my $old = <<'OLD';
 || $DB->record_exists_sql($sql, $params))
OLD
chop $old;
my $new = <<'NEW';
)
NEW
chop $new;
s/\Q$old\E/$new/ or die "B12 did not match";
