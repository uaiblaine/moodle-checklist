my $old = <<'OLD';
                return self::SKIP_ALL_CHILDREN;

OLD
chop $old;
my $new = <<'NEW';
                $data->userid = 0;

NEW
chop $new;
s/\Q$old\E/$new/ or die "B07 did not match";
