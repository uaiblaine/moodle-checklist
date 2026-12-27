my $old = <<'OLD';
return $this->is_shown([]);
OLD
chop $old;
my $new = <<'NEW';
return $this->is_shown(false);
NEW
chop $new;
s/\Q$old\E/$new/ or die "V04 did not match";
